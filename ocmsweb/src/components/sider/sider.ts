import { Component, DestroyRef, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { NavigationEnd, Router, RouterLink } from '@angular/router';
import { NzIconModule } from 'ng-zorro-antd/icon';
import { NzMenuModule } from 'ng-zorro-antd/menu';
import { filter } from 'rxjs';
import { I18n } from '../../common/i18n/i18n';

export interface SiderNavItem {
  link: string;
  titleKey: string;
  icon: string;
  exact: boolean;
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
  readonly activeUrl = signal(this.router.url);
  /** 根据 app.routes.ts 中 os 路由的子路由及 data 元信息动态生成导航 */
  readonly items: SiderNavItem[] = this.buildNavItems();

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

  private buildNavItems(): SiderNavItem[] {
    const osRoute = this.router.config.find(route => route.path === 'os');
    return (osRoute?.children ?? [])
      .filter(route => route.data?.['titleKey'])
      .map(route => {
        const path = route.path ?? '';
        return {
          link: path ? `/os/${path}` : '/os',
          titleKey: String(route.data?.['titleKey']),
          icon: String(route.data?.['icon'] ?? 'home'),
          exact: path === '',
        };
      });
  }
}
