import { HttpEventType, provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { HttpClient } from './http-client';

describe('HttpClient', () => {
  let client: HttpClient;
  let httpMock: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    client = TestBed.inject(HttpClient);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('should create an instance', () => {
    expect(client).toBeTruthy();
  });

  it('should send a GET request with headers and params', () => {
    let response: { id: number } | undefined;

    client
      .get<{ id: number }>('/api/users', {
        headers: { 'X-Test': 'true' },
        params: { id: 1 },
      })
      .subscribe((body) => (response = body));

    const request = httpMock.expectOne(
      (req) => req.url === '/api/users' && req.params.get('id') === '1',
    );
    expect(request.request.method).toBe('GET');
    expect(request.request.headers.get('X-Test')).toBe('true');

    request.flush({ id: 1 });
    expect(response).toEqual({ id: 1 });
  });

  it('should provide POST, PUT, PATCH and DELETE methods', () => {
    const requests = [
      {
        method: 'POST',
        url: '/api/post',
        send: () => client.post('/api/post', { name: 'Johnny' }),
      },
      { method: 'PUT', url: '/api/put', send: () => client.put('/api/put', { name: 'Johnny' }) },
      {
        method: 'PATCH',
        url: '/api/patch',
        send: () => client.patch('/api/patch', { name: 'Johnny' }),
      },
      { method: 'DELETE', url: '/api/delete', send: () => client.delete('/api/delete') },
    ];

    for (const item of requests) {
      item.send().subscribe();
      const request = httpMock.expectOne(item.url);
      expect(request.request.method).toBe(item.method);
      request.flush({});
    }
  });

  it('should upload form data and expose progress events', () => {
    const formData = new FormData();
    formData.append('file', new Blob(['content']), 'test.txt');
    let loaded = 0;
    let response: { id: number } | null = null;

    client.upload<{ id: number }>('/api/upload', formData).subscribe((event) => {
      if (event.type === HttpEventType.UploadProgress) {
        loaded = event.loaded;
      }
      if (event.type === HttpEventType.Response) {
        response = event.body;
      }
    });

    const request = httpMock.expectOne('/api/upload');
    expect(request.request.method).toBe('POST');
    expect(request.request.body).toBe(formData);
    expect(request.request.reportProgress).toBe(true);

    request.event({ type: HttpEventType.UploadProgress, loaded: 50, total: 100 });
    expect(loaded).toBe(50);

    request.flush({ id: 1 });
    expect(response).toEqual({ id: 1 });
  });

  it('should download a file as a blob', () => {
    const file = new Blob(['content'], { type: 'text/plain' });
    let response: Blob | undefined;

    client.download('/api/download').subscribe((body) => (response = body));

    const request = httpMock.expectOne('/api/download');
    expect(request.request.method).toBe('GET');
    expect(request.request.responseType).toBe('blob');

    request.flush(file);
    expect(response).toBe(file);
  });
});
