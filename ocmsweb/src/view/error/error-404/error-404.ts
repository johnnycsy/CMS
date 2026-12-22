import { isPlatformBrowser } from '@angular/common';
import { Component, PLATFORM_ID, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { NzButtonModule } from 'ng-zorro-antd/button';
import { NzIconModule } from 'ng-zorro-antd/icon';
import { NzSliderModule } from 'ng-zorro-antd/slider';
import { ThemeSwitchControl } from '../../../common/theme/theme-switch';

const SPEED_CACHE_KEY = 'ocmsweb.error404.speed';

@Component({
  selector: 'app-error-404',
  imports: [FormsModule, RouterLink, NzButtonModule, NzIconModule, NzSliderModule, ThemeSwitchControl],
  templateUrl: './error-404.html',
  styleUrl: './error-404.css',
})
export class Error404 {
  private readonly isBrowser = isPlatformBrowser(inject(PLATFORM_ID));
  private readonly router = inject(Router);

  readonly minSpeed = 0.25;
  readonly maxSpeed = 2;
  /** 动画速度，持久化缓存到 localStorage，刷新后保持一致 */
  readonly speed = signal(this.readCachedSpeed());
  /** 动画时长倍率：时长 = 基准时长 * timeScale */
  readonly timeScale = computed(() => (1 / this.speed()).toFixed(3));
  readonly tipFormatter = (value: number): string => `${value}x`;

  onSpeedChange(speed: number): void {
    this.speed.set(speed);
    this.cacheSpeed(speed);
  }

  goHome(): void {
    void this.router.navigateByUrl('/');
  }

  goBack(): void {
    if (!this.isBrowser) {
      return;
    }
    if (window.history.length > 1) {
      window.history.back();
    } else {
      void this.router.navigateByUrl('/');
    }
  }

  private readCachedSpeed(): number {
    if (!this.isBrowser) {
      return 1;
    }
    try {
      const cached = Number(localStorage.getItem(SPEED_CACHE_KEY));
      if (Number.isFinite(cached) && cached >= this.minSpeed && cached <= this.maxSpeed) {
        return cached;
      }
    } catch {
      // 忽略存储读取失败
    }
    return 1;
  }

  private cacheSpeed(speed: number): void {
    if (!this.isBrowser) {
      return;
    }
    try {
      localStorage.setItem(SPEED_CACHE_KEY, String(speed));
    } catch {
      // 忽略隐私模式或存储被禁用的情况
    }
  }
}
