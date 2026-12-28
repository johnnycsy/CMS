import { DOCUMENT, isPlatformBrowser } from '@angular/common';
import { Injectable, PLATFORM_ID, inject } from '@angular/core';

/**
 * 本地存储工具类
 * 使用简称 oLsCache 命名实现 LocalStorage 原始功能方法
 * 服务端渲染环境下读操作返回空值，写操作不执行
 * ---------------------------------------------------
 * author: Johnny
 * date: 2025-12-23
 * ---------------------------------------------------
 */
@Injectable({ providedIn: 'root' })
export class LocalStorage {
  private readonly storage: Storage | null = isPlatformBrowser(inject(PLATFORM_ID))
    ? (inject(DOCUMENT).defaultView?.localStorage ?? null)
    : null;

  get length(): number {
    return this.storage?.length ?? 0;
  }

  /** 清空本地存储 */
  clear(): void {
    this.storage?.clear();
  }

  /** 获取本地存储项 */
  getItem(key: string): string | null {
    return this.storage?.getItem(key) ?? null;
  }

  /** 获取本地存储项索引 */
  /** 获取本地存储项的键名 */
  key(index: number): string | null {
    return this.storage?.key(index) ?? null;
  }

  /** 删除本地存储项 */
  removeItem(key: string): void {
    this.storage?.removeItem(key);
  }

  /** 设置本地存储项 */
  setItem(key: string, value: string): void {
    this.storage?.setItem(key, value);
  }
}
