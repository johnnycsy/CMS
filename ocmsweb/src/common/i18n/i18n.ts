import { isPlatformBrowser } from '@angular/common';
import {
  Component,
  Injectable,
  PLATFORM_ID,
  afterNextRender,
  computed,
  inject,
  input,
  signal,
} from '@angular/core';
import { FormsModule } from '@angular/forms';
import { NzSegmentedModule, NzSegmentedOptions } from 'ng-zorro-antd/segmented';
import enUs from './en_us.json';
import zhCn from './zn_ch.json';

export type LangCode = 'zh-CN' | 'en-US';

export type TranslationTree = { readonly [key: string]: string | TranslationTree };

export interface LanguageOption {
  key: LangCode;
  label: string;
  dict: TranslationTree;
}

export const LANGUAGE_STORAGE_KEY = 'ocmsweb.language';

/** 支持的界面语言：简体中文、英文 */
export const LANGUAGE_OPTIONS: readonly LanguageOption[] = [
  { key: 'zh-CN', label: '中文', dict: zhCn as TranslationTree },
  { key: 'en-US', label: 'English', dict: enUs as TranslationTree },
];

/**
 * 全局多语言控制服务。
 * 任意页面注入后即可读取/切换语言：
 *   readonly i18n = inject(I18n);
 *   i18n.t('login.title');
 *   i18n.setLanguage('en-US');
 */
@Injectable({ providedIn: 'root' })
export class I18n {
  private readonly isBrowser = isPlatformBrowser(inject(PLATFORM_ID));
  private readonly langSignal = signal<LangCode>('zh-CN');
  private readonly dict = computed(
    () => LANGUAGE_OPTIONS.find(option => option.key === this.langSignal())?.dict ?? LANGUAGE_OPTIONS[0].dict,
  );

  readonly lang = this.langSignal.asReadonly();
  readonly options = LANGUAGE_OPTIONS;
  readonly isEnglish = computed(() => this.langSignal() === 'en-US');

  constructor() {
    if (!this.isBrowser) {
      return;
    }
    // 等待首次渲染/水合完成后再应用缓存语言，避免与服务端预渲染文案不一致
    afterNextRender(() => {
      this.applyLanguage(this.readStoredLang());
    });
  }

  setLanguage(lang: LangCode): void {
    this.applyLanguage(lang);
    if (!this.isBrowser) {
      return;
    }
    try {
      localStorage.setItem(LANGUAGE_STORAGE_KEY, lang);
    } catch {
      // 忽略隐私模式或存储被禁用的情况
    }
  }

  /** 按 a.b.c 路径读取当前语言文案，未命中时回退为 key */
  t(key: string): string {
    let node: string | TranslationTree | undefined = this.dict();
    for (const part of key.split('.')) {
      if (typeof node !== 'object' || node === null) {
        return key;
      }
      node = node[part];
    }
    return typeof node === 'string' ? node : key;
  }

  private readStoredLang(): LangCode {
    try {
      const stored = localStorage.getItem(LANGUAGE_STORAGE_KEY);
      if (stored && LANGUAGE_OPTIONS.some(option => option.key === stored)) {
        return stored as LangCode;
      }
    } catch {
      // 忽略存储读取失败
    }
    return 'zh-CN';
  }

  private applyLanguage(lang: LangCode): void {
    this.langSignal.set(lang);
    if (!this.isBrowser) {
      return;
    }
    document.documentElement.setAttribute('lang', lang);
  }
}

/** 可直接在任意页面复用的语言切换控件：<app-i18n-switch /> */
@Component({
  selector: 'app-i18n-switch',
  imports: [FormsModule, NzSegmentedModule],
  template: `
    <nz-segmented
      nzShape="round"
      nzSize="small"
      [nzBlock]="block()"
      [nzOptions]="options"
      [ngModel]="lang()"
      [ngModelOptions]="{ standalone: true }"
      (ngModelChange)="onLangChange($event)"
      aria-label="切换界面语言"
    ></nz-segmented>
  `,
  styles: [':host { display: inline-flex; }'],
})
export class I18nSwitch {
  private readonly i18n = inject(I18n);

  /** 撑满容器宽度，使中英文等不同文案下控件宽度保持一致 */
  readonly block = input(false);
  readonly lang = this.i18n.lang;
  readonly options: NzSegmentedOptions = LANGUAGE_OPTIONS.map(option => ({
    value: option.key,
    label: option.label,
  }));

  onLangChange(value: string | number): void {
    this.i18n.setLanguage(value as LangCode);
  }
}
