import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { ArrowLeftOutline, HomeOutline, ThunderboltOutline } from '@ant-design/icons-angular/icons';
import { provideNzIcons } from 'ng-zorro-antd/icon';

import { Error404 } from './error-404';

describe('Error404', () => {
  let component: Error404;
  let fixture: ComponentFixture<Error404>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [Error404],
      providers: [provideRouter([]), provideNzIcons([ArrowLeftOutline, HomeOutline, ThunderboltOutline])],
    }).compileComponents();

    fixture = TestBed.createComponent(Error404);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
