import {
  ApplicationConfig,
  PLATFORM_ID,
  inject,
  provideAppInitializer,
  provideBrowserGlobalErrorListeners,
} from '@angular/core';
import { DOCUMENT, isPlatformBrowser } from '@angular/common';
import { provideHttpClient, withFetch } from '@angular/common/http';
import { provideRouter, TitleStrategy } from '@angular/router';

import { routes } from './app.routes';
import { provideClientHydration, withEventReplay } from '@angular/platform-browser';
import { provideNzIcons } from 'ng-zorro-antd/icon';
import { zh_CN, provideNzI18n } from 'ng-zorro-antd/i18n';
import {
  ArrowLeftOutline,
  DownOutline,
  HomeOutline,
  LockOutline,
  LoginOutline,
  LogoutOutline,
  MenuFoldOutline,
  MenuUnfoldOutline,
  SafetyCertificateOutline,
  TeamOutline,
  ThunderboltOutline,
  UserOutline,
} from '@ant-design/icons-angular/icons';
import { registerLocaleData } from '@angular/common';
import zh from '@angular/common/locales/zh';
import { ThemeSwitch } from '../common/theme/theme-switch';
import { App } from '../common/config/app';
import { AppTitleStrategy } from './app-title-strategy';

registerLocaleData(zh);

export const appConfig: ApplicationConfig = {
  providers: [
    provideBrowserGlobalErrorListeners(),
    provideHttpClient(withFetch()),
    provideRouter(routes),
    { provide: TitleStrategy, useClass: AppTitleStrategy },
    provideClientHydration(withEventReplay()),
    provideNzI18n(zh_CN),
    provideNzIcons([
      ArrowLeftOutline,
      DownOutline,
      HomeOutline,
      LockOutline,
      LoginOutline,
      LogoutOutline,
      MenuFoldOutline,
      MenuUnfoldOutline,
      SafetyCertificateOutline,
      TeamOutline,
      ThunderboltOutline,
      UserOutline,
    ]),
    provideAppInitializer(() => {
      inject(ThemeSwitch);
      if (isPlatformBrowser(inject(PLATFORM_ID))) {
        App.applyAnimationVars(inject(DOCUMENT).documentElement);
      }
    }),
  ],
};
