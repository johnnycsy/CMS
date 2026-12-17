<?php

namespace App\Http\Controllers\Cms\Server;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * 通用 CRUD 业务服务。
 *
 * 子类通过 resources 声明「资源标识 => 模型类」映射，通过 rules 声明各资源的验证规则。
 * 所有数据访问集中在此，Controller 层只负责参数接收与响应组织。
 */
abstract class CrudServer
{
    /** @var array<string, class-string<Model>> */
    protected array $resources = [];

    /** @var array<string, array<string, string>> */
    protected array $rules = [];

    /**
     * 资源标识 => 中文名称，用于响应消息。
     *
     * @var array<string, string>
     */
    protected array $labels = [];

    public function supports(string $resource): bool
    {
        return isset($this->resources[$resource]);
    }

    /**
     * @return class-string<Model>
     */
    public function resolve(string $resource): string
    {
        if (! $this->supports($resource)) {
            throw new InvalidArgumentException("未知资源：{$resource}");
        }

        return $this->resources[$resource];
    }

    /** @return array<string, string> */
    public function labels(): array
    {
        return $this->labels;
    }

    /**
     * @return array<string, string>
     */
    public function rules(string $resource, ?int $id = null): array
    {
        $modelClass = $this->resolve($resource);
        $model = new $modelClass;
        $fillable = $model->getFillable();

        $rules = array_intersect_key($this->rules[$resource] ?? [], array_flip($fillable));

        if ($id !== null) {
            foreach ($rules as $field => $rule) {
                if (str_contains($rule, 'unique:')) {
                    $rules[$field] = preg_replace('/unique:([^,]+),([^,|]+)/', 'unique:$1,$2,'.$id, $rule) ?? $rule;
                }
            }
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function list(string $resource, array $filters = []): LengthAwarePaginator
    {
        $modelClass = $this->resolve($resource);
        $model = new $modelClass;
        $query = $modelClass::query();

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '' && in_array('name', $model->getFillable(), true)) {
            $query->where('name', 'like', "%{$keyword}%");
        }

        foreach ($model->getFillable() as $field) {
            if (! array_key_exists($field, $filters) || $filters[$field] === '' || $filters[$field] === null) {
                continue;
            }
            if ($field === 'name') {
                continue;
            }
            $query->where($field, $filters[$field]);
        }

        $sortBy = (string) ($filters['sort_by'] ?? 'id');
        $sortOrder = strtolower((string) ($filters['sort_order'] ?? 'desc'));
        $allowedSort = in_array($sortBy, array_merge(['id', 'created_at', 'updated_at'], $model->getFillable()), true)
            ? $sortBy
            : 'id';

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->orderBy($allowedSort, $sortOrder === 'asc' ? 'asc' : 'desc')
            ->paginate($perPage > 0 && $perPage <= 100 ? $perPage : 15);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(string $resource, array $data): Model
    {
        $modelClass = $this->resolve($resource);
        $model = new $modelClass;

        if (in_array('slug', $model->getFillable(), true) && ! empty($data['name']) && empty($data['slug'])) {
            $data['slug'] = Str::slug((string) $data['name']);
        }

        return $modelClass::query()->create($this->filterFillable($model, $data));
    }

    public function find(string $resource, int $id): Model
    {
        $modelClass = $this->resolve($resource);

        return $modelClass::query()->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(string $resource, int $id, array $data): Model
    {
        $model = $this->find($resource, $id);
        $model->fill($this->filterFillable($model, $data));
        $model->save();

        return $model->refresh();
    }

    public function delete(string $resource, int $id): void
    {
        $this->find($resource, $id)->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function filterFillable(Model $model, array $data): array
    {
        return array_intersect_key($data, array_flip($model->getFillable()));
    }
}
