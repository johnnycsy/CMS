import { isPlatformBrowser } from '@angular/common';
import { Component, Injectable, PLATFORM_ID, computed, inject, input, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { NzSegmentedModule, NzSegmentedOptions } from 'ng-zorro-antd/segmented';
import { I18n } from '../i18n/i18n';

export type ThemeMode = 'default' | 'dark' | 'compact' | 'aliyun';

export interface ThemeOption {
  key: ThemeMode;
  labelKey: string;
  stylesheet: string;
  dark: boolean;
}

export const THEME_STORAGE_KEY = 'ocmsweb.theme';
export const THEME_STYLESHEET_ID = 'ng-zorro-theme';

/** NG-ZORRO 官方主题样式：默认、暗色、紧凑、阿里云；显示名称由 i18n 提供 */
export const THEME_OPTIONS: readonly ThemeOption[] = [
  { key: 'default', labelKey: 'theme.default', stylesheet: 'themes/ng-zorro-antd.min.css', dark: false },
  { key: 'dark', labelKey: 'theme.dark', stylesheet: 'themes/ng-zorro-antd.dark.min.css', dark: true },
  { key: 'compact', labelKey: 'theme.compact', stylesheet: 'themes/ng-zorro-antd.compact.min.css', dark: false },
  { key: 'aliyun', labelKey: 'theme.aliyun', stylesheet: 'themes/ng-zorro-antd.aliyun.min.css', dark: false },
];

/**
 * 全局主题控制服务。
 * 任意页面注入后即可读取/切换主题：
 *   readonly themeSwitch = inject(ThemeSwitch);
 *   themeSwitch.setTheme('dark');
 */
@Injectable({ providedIn: 'root' })
export class ThemeSwitch {
  private readonly isBrowser = isPlatformBrowser(inject(PLATFORM_ID));
  private readonly themeSignal = signal<ThemeMode>('default');

  readonly theme = this.themeSignal.asReadonly();
  readonly options = THEME_OPTIONS;
  readonly current = computed(
    () => THEME_OPTIONS.find(option => option.key === this.themeSignal()) ?? THEME_OPTIONS[0],
  );
  readonly isDark = computed(() => this.current().dark);

  constructor() {
    if (!this.isBrowser) {
      return;
    }
    this.applyTheme(this.readStoredTheme());
  }

  setTheme(mode: ThemeMode): void {
    this.applyTheme(mode);
    if (!this.isBrowser) {
      return;
    }
    try {
      localStorage.setItem(THEME_STORAGE_KEY, mode);
    } catch {
      // 忽略隐私模式或存储被禁用的情况
    }
  }

  private readStoredTheme(): ThemeMode {
    try {
      const stored = localStorage.getItem(THEME_STORAGE_KEY);
      if (stored && THEME_OPTIONS.some(option => option.key === stored)) {
        return stored as ThemeMode;
      }
    } catch {
      // 忽略存储读取失败
    }
    return 'default';
  }

  private applyTheme(mode: ThemeMode): void {
    this.themeSignal.set(mode);
    if (!this.isBrowser) {
      return;
    }
    const option = THEME_OPTIONS.find(item => item.key === mode) ?? THEME_OPTIONS[0];
    document.documentElement.setAttribute('data-theme', option.key);

    let link = document.getElementById(THEME_STYLESHEET_ID) as HTMLLinkElement | null;
    if (!link) {
      link = document.createElement('link');
      link.id = THEME_STYLESHEET_ID;
      link.rel = 'stylesheet';
      document.head.appendChild(link);
    }
    if (link.getAttribute('href') !== option.stylesheet) {
      link.setAttribute('href', option.stylesheet);
    }
  }
}

/** 可直接在任意页面复用的主题切换控件：<app-theme-switch /> */
@Component({
  selector: 'app-theme-switch',
  imports: [FormsModule, NzSegmentedModule],
  template: `
    <nz-segmented
      nzShape="round"
      nzSize="small"
      [nzBlock]="block()"
      [nzOptions]="options()"
      [ngModel]="theme()"
      [ngModelOptions]="{ standalone: true }"
      (ngModelChange)="onThemeChange($event)"
      aria-label="切换界面主题"
    ></nz-segmented>
  `,
  styles: [':host { display: inline-flex; }'],
})
export class ThemeSwitchControl {
  private readonly themeSwitch = inject(ThemeSwitch);
  private readonly i18n = inject(I18n);

  /** 撑满容器宽度，使不同主题文案下控件宽度保持一致 */
  readonly block = input(false);
  readonly theme = this.themeSwitch.theme;
  readonly options = computed<NzSegmentedOptions>(() =>
    THEME_OPTIONS.map(option => ({
      value: option.key,
      label: this.i18n.t(option.labelKey),
    })),
  );

  onThemeChange(value: string | number): void {
    this.themeSwitch.setTheme(value as ThemeMode);
  }
}
