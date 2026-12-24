import { Component, DestroyRef, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { NavigationEnd, Router, RouterLink } from '@angular/router';
import { NzIconModule } from 'ng-zorro-antd/icon';
import { NzMenuModule } from 'ng-zorro-antd/menu';
import { filter } from 'rxjs';
import { App } from '../../common/config/app';
import { I18n } from '../../common/i18n/i18n';

export interface SiderNavItem {
  link: string;
  titleKey: string;
  icon: string;
  exact: boolean;
}

export interface SiderNavGroup {
  key: string;
  titleKey: string;
  items: SiderNavItem[];
}

@Component({
  selector: 'app-sider',
  imports: [RouterLink, NzIconModule, NzMenuModule],
  templateUrl: './sider.html',
  styleUrl: './sider.css',
})
export class Sider {
  private readonly router = inject(Router);
  private readonly destroyRef = inject(DestroyRef);

  readonly i18n = inject(I18n);
  readonly app = App;
  readonly activeUrl = signal(this.router.url);
  /** 根据 app.routes.ts 中 os 路由的子路由、分组及 data 元信息动态生成导航 */
  readonly groups: SiderNavGroup[] = this.buildNavGroups();

  constructor() {
    this.router.events
      .pipe(
        filter((event): event is NavigationEnd => event instanceof NavigationEnd),
        takeUntilDestroyed(this.destroyRef),
      )
      .subscribe(event => this.activeUrl.set(event.urlAfterRedirects));
  }

  isActive(item: SiderNavItem): boolean {
    const url = this.activeUrl().split('?')[0].split('#')[0];
    if (item.exact) {
      return url === '/os' || url === '/os/';
    }
    return url === item.link || url.startsWith(`${item.link}/`);
  }

  private buildNavGroups(): SiderNavGroup[] {
    const osRoute = this.router.config.find(route => route.path === 'os');
    const groups: SiderNavGroup[] = [];

    for (const route of osRoute?.children ?? []) {
      if (!route.data?.['titleKey']) {
        continue;
      }

      const path = route.path ?? '';
      const item: SiderNavItem = {
        link: path ? `/os/${path}` : '/os',
        titleKey: String(route.data['titleKey']),
        icon: String(route.data['icon'] ?? 'home'),
        exact: path === '',
      };

      const groupKey = String(route.data['group'] ?? 'default');
      let group = groups.find(entry => entry.key === groupKey);
      if (!group) {
        group = { key: groupKey, titleKey: `menu.groups.${groupKey}`, items: [] };
        groups.push(group);
      }
      group.items.push(item);
    }

    return groups;
  }
}
