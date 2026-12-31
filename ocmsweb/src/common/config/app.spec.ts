import { App } from './app';

describe('App', () => {
  it('should create an instance', () => {
    expect(new App()).toBeTruthy();
  });

  it('should provide the default api host', () => {
    expect(App.getApiHost()).toBe('http://127.0.0.1/CMS/ocmsapi/public/');
  });

  it('should join the api host and path', () => {
    expect(App.getApiUrl('/app/user/get')).toBe(
      'http://127.0.0.1/CMS/ocmsapi/public/api/app/user/get',
    );
  });
});
