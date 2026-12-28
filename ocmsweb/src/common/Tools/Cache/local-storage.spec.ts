import { DOCUMENT } from '@angular/common';
import { PLATFORM_ID } from '@angular/core';
import { TestBed } from '@angular/core/testing';

import { LocalStorage } from './local-storage';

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

describe('LocalStorage', () => {
  let browserStorage: Storage;

  beforeEach(() => {
    browserStorage = createStorage();
    TestBed.configureTestingModule({
      providers: [
        { provide: DOCUMENT, useValue: { defaultView: { localStorage: browserStorage } } },
      ],
    });
  });

  it('should create an instance', () => {
    expect(TestBed.inject(LocalStorage)).toBeTruthy();
  });

  it('should provide the native storage operations', () => {
    const storage = TestBed.inject(LocalStorage);

    storage.setItem('first', 'one');
    expect(storage.getItem('first')).toBe('one');
    expect(storage.key(0)).toBe('first');
    expect(storage.length).toBe(1);
    expect(storage.getItem('missing')).toBeNull();

    storage.setItem('second', 'two');
    expect(storage.length).toBe(2);

    storage.removeItem('first');
    expect(storage.getItem('first')).toBeNull();
    expect(storage.length).toBe(1);

    storage.clear();
    expect(storage.getItem('second')).toBeNull();
    expect(storage.length).toBe(0);
  });

  it('should not access local storage during server rendering', () => {
    browserStorage.setItem('existing', 'value');
    TestBed.configureTestingModule({
      providers: [{ provide: PLATFORM_ID, useValue: 'server' }],
    });
    const storage = TestBed.inject(LocalStorage);

    expect(storage.getItem('existing')).toBeNull();
    expect(storage.key(0)).toBeNull();
    expect(storage.length).toBe(0);

    storage.setItem('server', 'value');
    storage.removeItem('existing');
    storage.clear();

    expect(browserStorage.getItem('existing')).toBe('value');
    expect(browserStorage.getItem('server')).toBeNull();
  });
});
