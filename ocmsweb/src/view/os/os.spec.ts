import {
  DownOutline,
  HomeOutline,
  LogoutOutline,
  MenuFoldOutline,
  MenuUnfoldOutline,
  SafetyCertificateOutline,
  TeamOutline,
  UserOutline,
} from '@ant-design/icons-angular/icons';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideNzIcons } from 'ng-zorro-antd/icon';
import { routes } from '../../app/app.routes';

import { Os } from './os';

describe('Os', () => {
  let component: Os;
  let fixture: ComponentFixture<Os>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [Os],
      providers: [
        provideRouter(routes),
        provideNzIcons([
          DownOutline,
          HomeOutline,
          LogoutOutline,
          MenuFoldOutline,
          MenuUnfoldOutline,
          SafetyCertificateOutline,
          TeamOutline,
          UserOutline,
        ]),
      ],
    }).compileComponents();

    fixture = TestBed.createComponent(Os);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
