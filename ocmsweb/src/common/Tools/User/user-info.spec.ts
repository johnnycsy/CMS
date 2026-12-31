import { DOCUMENT } from '@angular/common';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { App } from '../../config/app';
import { USER_INFO_STORAGE_KEY, UserEntity, UserInfo } from './user-info';

function createStorage(): Storage {
  const values = new Map<string, string>();

  return {
    get length() {
      return values.size;
    },
    clear: () => values.clear(),
    getItem: (key) => values.get(key) ?? null,
    key: (index) => [...values.keys()][index] ?? null,
    removeItem: (key) => {
      values.delete(key);
    },
    setItem: (key, value) => {
      values.set(key, value);
    },
  };
}

function createUser(patch: Partial<UserEntity> = {}): UserEntity {
  return {
    id: 1,
    create_time: null,
    update_time: null,
    guid: null,
    oc_notes: null,
    oc_des: null,
    oc_taps: null,
    user_name: 'johnny',
    user_code: 'J0001',
    nick_name: 'Johnny',
    usr_sex: null,
    date_birth: null,
    usr_des: null,
    usr_taps: null,
    usr_personality: null,
    ...patch,
  };
}

describe('UserInfo', () => {
  let browserStorage: Storage;
  let httpMock: HttpTestingController;

  beforeEach(() => {
    browserStorage = createStorage();
    TestBed.configureTestingModule({
      providers: [
        provideHttpClient(),
        provideHttpClientTesting(),
        { provide: DOCUMENT, useValue: { defaultView: { localStorage: browserStorage } } },
      ],
    });
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('should create an instance without a logged in user', () => {
    const service = TestBed.inject(UserInfo);

    expect(service).toBeTruthy();
    expect(service.user()).toBeNull();
    expect(service.isLoggedIn()).toBe(false);
  });

  it('should query the user by code, cache it and emit the login event', () => {
    const service = TestBed.inject(UserInfo);
    const user = createUser();
    let loginEvent: UserEntity | undefined;
    let result: UserEntity | undefined;
    service.login$.subscribe((value) => (loginEvent = value));

    service.login('J0001').subscribe((value) => (result = value));

    const request = httpMock.expectOne(
      (req) =>
        req.url === App.getApiUrl('/app/user/get') && req.params.get('user_code') === 'J0001',
    );
    expect(request.request.method).toBe('GET');
    expect(request.request.url).toBe('http://127.0.0.1/CMS/ocmsapi/public/api/app/user/get');

    request.flush({ data: [user] });

    expect(result).toEqual(user);
    expect(loginEvent).toEqual(user);
    expect(service.user()).toEqual(user);
    expect(service.isLoggedIn()).toBe(true);
    expect(browserStorage.getItem(USER_INFO_STORAGE_KEY)).toBe(JSON.stringify(user));
  });

  it('should fail the login when the account does not exist', () => {
    const service = TestBed.inject(UserInfo);
    let error: Error | undefined;

    service.login('missing').subscribe({ error: (err: Error) => (error = err) });
    httpMock.expectOne((req) => req.url === App.getApiUrl('/app/user/get')).flush({ data: [] });

    expect(error?.message).toBe('用户不存在：missing');
    expect(service.user()).toBeNull();
    expect(service.isLoggedIn()).toBe(false);
  });

  it('should restore user info from the personal cache', () => {
    const user = createUser({ id: 9, user_name: 'cached' });
    browserStorage.setItem(USER_INFO_STORAGE_KEY, JSON.stringify(user));

    const service = TestBed.inject(UserInfo);

    expect(service.user()).toEqual(user);
    expect(service.isLoggedIn()).toBe(true);
  });

  it('should ignore corrupted cache data', () => {
    browserStorage.setItem(USER_INFO_STORAGE_KEY, '{invalid');

    const service = TestBed.inject(UserInfo);

    expect(service.user()).toBeNull();
  });

  it('should merge updates into the current user and cache', () => {
    browserStorage.setItem(USER_INFO_STORAGE_KEY, JSON.stringify(createUser()));
    const service = TestBed.inject(UserInfo);

    service.update({ nick_name: 'Updated', usr_taps: 'admin' });

    expect(service.user()).toEqual(createUser({ nick_name: 'Updated', usr_taps: 'admin' }));
    expect(browserStorage.getItem(USER_INFO_STORAGE_KEY)).toBe(
      JSON.stringify(createUser({ nick_name: 'Updated', usr_taps: 'admin' })),
    );
  });

  it('should not update the user info when logged out', () => {
    const service = TestBed.inject(UserInfo);

    service.update({ nick_name: 'Updated' });

    expect(service.user()).toBeNull();
    expect(browserStorage.getItem(USER_INFO_STORAGE_KEY)).toBeNull();
  });

  it('should clear the cache and emit the logout event', () => {
    browserStorage.setItem(USER_INFO_STORAGE_KEY, JSON.stringify(createUser()));
    const service = TestBed.inject(UserInfo);
    let loggedOut = false;
    service.logout$.subscribe(() => (loggedOut = true));

    service.logout();

    expect(service.user()).toBeNull();
    expect(service.isLoggedIn()).toBe(false);
    expect(loggedOut).toBe(true);
    expect(browserStorage.getItem(USER_INFO_STORAGE_KEY)).toBeNull();
  });
});
