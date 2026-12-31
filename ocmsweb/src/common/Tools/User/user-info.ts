import { computed, inject, Injectable, signal } from '@angular/core';
import { map, Observable, Subject } from 'rxjs';
import { App } from '../../config/app';
import { LocalStorage } from '../Cache/local-storage';
import { HttpClient } from '../Http/http-client';

/** 用户实体，对应接口文档 components.schemas.UserEntity */
export interface UserEntity {
  id: number;
  create_time: string | null;
  update_time: string | null;
  guid: number | null;
  oc_notes: string | null;
  oc_des: string | null;
  oc_taps: string | null;
  user_name: string | null;
  user_code: string | null;
  nick_name: string | null;
  usr_sex: string | null;
  date_birth: string | null;
  usr_des: string | null;
  usr_taps: string | null;
  usr_personality: string | null;
}

/** 用户分页查询结果，对应接口文档 /app/user/get 的响应体 */
interface UserPageResult {
  data: UserEntity[];
}

/** 按账号查询用户的接口路径 */
const USER_GET_PATH = '/app/user/get';

export const USER_INFO_STORAGE_KEY = 'ocmsweb.user.info';

/**
 * 用户信息工具类
 * 提供用户信息的封装方法
 * 提供个人信息的本地缓存，以及登录 / 注销事件
 * ---------------------------------------------------
 * author: Johnny
 * date: 2025-12-23
 * ---------------------------------------------------
 */
@Injectable({ providedIn: 'root' })
export class UserInfo {
  private readonly storage = inject(LocalStorage);
  private readonly http = inject(HttpClient);
  private readonly loginSubject = new Subject<UserEntity>();
  private readonly logoutSubject = new Subject<void>();
  private readonly userSignal = signal<UserEntity | null>(this.readCache());

  /** 当前登录用户，未登录时为 null */
  readonly user = this.userSignal.asReadonly();
  readonly isLoggedIn = computed(() => this.userSignal() !== null);
  /** 登录成功事件，携带最新用户信息 */
  readonly login$: Observable<UserEntity> = this.loginSubject.asObservable();
  /** 注销事件 */
  readonly logout$: Observable<void> = this.logoutSubject.asObservable();

  /**
   * 按账号（user_code）调用用户查询接口，查询成功后写入个人信息、同步缓存并触发登录事件
   */
  login(userCode: string): Observable<UserEntity> {
    return this.http
      .get<UserPageResult>(App.getApiUrl(USER_GET_PATH), { params: { user_code: userCode } })
      .pipe(
        map((result) => {
          const user = result.data[0];
          if (!user) {
            throw new Error(`用户不存在：${userCode}`);
          }
          this.applyUser(user);
          return user;
        }),
      );
  }

  /** 合并更新当前用户信息并同步缓存；未登录时忽略 */
  update(patch: Partial<UserEntity>): void {
    const current = this.userSignal();
    if (!current) {
      return;
    }
    const next = { ...current, ...patch };
    this.userSignal.set(next);
    this.writeCache(next);
  }

  /** 清除用户信息与个人缓存，并触发注销事件 */
  logout(): void {
    this.userSignal.set(null);
    this.storage.removeItem(USER_INFO_STORAGE_KEY);
    this.logoutSubject.next();
  }

  /** 读取个人缓存中的用户信息，数据缺失或损坏时返回 null */
  private readCache(): UserEntity | null {
    const raw = this.storage.getItem(USER_INFO_STORAGE_KEY);
    if (!raw) {
      return null;
    }
    try {
      const parsed: unknown = JSON.parse(raw);
      return parsed !== null && typeof parsed === 'object' ? (parsed as UserEntity) : null;
    } catch {
      return null;
    }
  }

  private writeCache(user: UserEntity): void {
    this.storage.setItem(USER_INFO_STORAGE_KEY, JSON.stringify(user));
  }

  private applyUser(user: UserEntity): void {
    this.userSignal.set(user);
    this.writeCache(user);
    this.loginSubject.next(user);
  }
}
