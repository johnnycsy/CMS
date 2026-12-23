import { TestBed } from '@angular/core/testing';

import { I18n } from './i18n';

describe('I18n', () => {
  it('should create an instance and translate by key', () => {
    TestBed.configureTestingModule({});
    const i18n = TestBed.inject(I18n);
    expect(i18n).toBeTruthy();
    expect(i18n.t('login.title')).toBe('欢迎回来');
    i18n.setLanguage('en-US');
    expect(i18n.t('login.title')).toBe('Welcome back');
  });
});
