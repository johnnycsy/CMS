import {
  HttpClient as AngularHttpClient,
  HttpContext,
  HttpEvent,
  HttpHeaders,
  HttpParams,
} from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

export interface HttpRequestOptions {
  headers?: HttpHeaders | Record<string, string | string[]>;
  context?: HttpContext;
  params?:
    | HttpParams
    | Record<string, string | number | boolean | ReadonlyArray<string | number | boolean>>;
  reportProgress?: boolean;
  withCredentials?: boolean;
}

/**
 * HTTP 客户端工具类
 * 封装Angular HttpClient 功能方法，提供统一的接口调用
 * 实现 基础的 HTTP 请求方法
 * get, post, put, delete, patch
 * 实现 文件上传下载功能
 * ---------------------------------------------------
 * author: Johnny
 * date: 2025-12-23
 * ---------------------------------------------------
 */
@Injectable({ providedIn: 'root' })
export class HttpClient {
  private readonly http = inject(AngularHttpClient);

  get<T>(url: string, options: HttpRequestOptions = {}): Observable<T> {
    return this.http.get<T>(url, options);
  }

  post<T>(url: string, body: unknown, options: HttpRequestOptions = {}): Observable<T> {
    return this.http.post<T>(url, body, options);
  }

  put<T>(url: string, body: unknown, options: HttpRequestOptions = {}): Observable<T> {
    return this.http.put<T>(url, body, options);
  }

  patch<T>(url: string, body: unknown, options: HttpRequestOptions = {}): Observable<T> {
    return this.http.patch<T>(url, body, options);
  }

  delete<T>(url: string, options: HttpRequestOptions = {}): Observable<T> {
    return this.http.delete<T>(url, options);
  }

  /** 上传 FormData，并通过 HttpEvent 暴露上传进度及响应结果 */
  upload<T>(
    url: string,
    formData: FormData,
    options: HttpRequestOptions = {},
  ): Observable<HttpEvent<T>> {
    return this.http.post<T>(url, formData, {
      ...options,
      observe: 'events',
      reportProgress: true,
    });
  }

  download(url: string, options: HttpRequestOptions = {}): Observable<Blob> {
    return this.http.get(url, {
      ...options,
      responseType: 'blob',
    });
  }
}
