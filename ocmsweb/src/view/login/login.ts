import { isPlatformBrowser } from '@angular/common';
import { Component, DestroyRef, PLATFORM_ID, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { NzButtonModule } from 'ng-zorro-antd/button';
import { NzCheckboxModule } from 'ng-zorro-antd/checkbox';
import { NzFormModule } from 'ng-zorro-antd/form';
import { NzIconModule } from 'ng-zorro-antd/icon';
import { NzInputModule } from 'ng-zorro-antd/input';
import { NzMessageService } from 'ng-zorro-antd/message';
import { I18n, I18nSwitch } from '../../common/i18n/i18n';
import { ThemeSwitch, ThemeSwitchControl } from '../../common/theme/theme-switch';

const REMEMBER_KEY = 'ocmsweb.login.remembered';

@Component({
  selector: 'app-login',
  imports: [
    ReactiveFormsModule,
    NzButtonModule,
    NzCheckboxModule,
    NzFormModule,
    NzIconModule,
    NzInputModule,
    I18nSwitch,
    ThemeSwitchControl,
  ],
  templateUrl: './login.html',
  styleUrl: './login.css',
})
export class Login {
  private readonly fb = inject(FormBuilder);
  private readonly router = inject(Router);
  private readonly message = inject(NzMessageService);
  private readonly destroyRef = inject(DestroyRef);
  private readonly isBrowser = isPlatformBrowser(inject(PLATFORM_ID));

  readonly themeSwitch = inject(ThemeSwitch);
  readonly i18n = inject(I18n);
  readonly loading = signal(false);
  /** 页脚版权年份动态范围：起始年份 - 当前年份 */
  readonly copyrightYears = `${2020} - ${new Date().getFullYear()}`;
  private timer: ReturnType<typeof setTimeout> | null = null;

  readonly loginForm = this.fb.nonNullable.group({
    username: [this.readRememberedUsername(), [Validators.required]],
    password: ['', [Validators.required]],
    remember: [this.readRememberedUsername().length > 0],
  });

  constructor() {
    this.destroyRef.onDestroy(() => {
      if (this.timer) {
        clearTimeout(this.timer);
      }
    });
  }

  submit(): void {
    if (this.loading()) {
      return;
    }
    if (this.loginForm.invalid) {
      Object.values(this.loginForm.controls).forEach(control => {
        control.markAsDirty();
        control.updateValueAndValidity({ onlySelf: true });
      });
      return;
    }

    const { username, remember } = this.loginForm.getRawValue();
    this.loading.set(true);
    this.timer = setTimeout(() => {
      this.loading.set(false);
      this.persistRememberedUsername(remember ? username.trim() : '');
      this.message.success(this.i18n.t('login.success'));
      void this.router.navigateByUrl('/os');
    }, 600);
  }

  forgot(): void {
    this.message.info(this.i18n.t('login.forgotTip'));
  }

  private readRememberedUsername(): string {
    if (!this.isBrowser) {
      return '';
    }
    try {
      return localStorage.getItem(REMEMBER_KEY) ?? '';
    } catch {
      return '';
    }
  }

  private persistRememberedUsername(username: string): void {
    if (!this.isBrowser) {
      return;
    }
    try {
      if (username) {
        localStorage.setItem(REMEMBER_KEY, username);
      } else {
        localStorage.removeItem(REMEMBER_KEY);
      }
    } catch {
      // 忽略隐私模式或存储被禁用的情况
    }
  }
}
