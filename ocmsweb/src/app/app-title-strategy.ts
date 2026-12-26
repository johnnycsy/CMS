import { Injectable, effect, inject, signal } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { RouterStateSnapshot, TitleStrategy } from '@angular/router';
import { App } from '../common/config/app';
import { I18n } from '../common/i18n/i18n';

/**
 * 全局页面标题策略：
 * 从路由 data.titleKey 读取标题文案，追加系统名称后写入 <title>。
 * 例：/os -> 「首页 · OCMS」；未配置 titleKey 时回退为「OCMS · 内容管理系统」。
 */
@Injectable({ providedIn: 'root' })
export class AppTitleStrategy extends TitleStrategy {
  private readonly pageTitle = inject(Title);
  private readonly i18n = inject(I18n);
  private readonly titleKey = signal<string | null>(null);

  constructor() {
    super();
    // 语言切换时同步刷新标题文案
    effect(() => {
      this.i18n.lang();
      this.titleKey();
      this.applyTitle();
    });
  }

  override updateTitle(snapshot: RouterStateSnapshot): void {
    this.titleKey.set(this.resolveTitleKey(snapshot));
    this.applyTitle();
  }

  /** 取最深一层配置了 titleKey 的路由 */
  private resolveTitleKey(snapshot: RouterStateSnapshot): string | null {
    let key: string | null = null;
    let route = snapshot.root;
    while (route.firstChild) {
      route = route.firstChild;
      const titleKey = route.data?.['titleKey'];
      if (typeof titleKey === 'string') {
        key = titleKey;
      }
    }
    return key;
  }

  private applyTitle(): void {
    const key = this.titleKey();
    const appName = App.getName();
    this.pageTitle.setTitle(key ? `${this.i18n.t(key)} · ${appName}` : `${appName} · ${this.i18n.t('brand.subtitle')}`);
  }
}
