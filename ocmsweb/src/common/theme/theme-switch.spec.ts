import { TestBed } from '@angular/core/testing';
import { ThemeSwitch } from './theme-switch';

describe('ThemeSwitch', () => {
  it('should create an instance', () => {
    TestBed.configureTestingModule({});
    const service = TestBed.inject(ThemeSwitch);
    expect(service).toBeTruthy();
    expect(service.theme()).toBe('default');
  });
});
