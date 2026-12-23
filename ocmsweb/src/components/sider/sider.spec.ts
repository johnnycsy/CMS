import { HomeOutline, TeamOutline } from '@ant-design/icons-angular/icons';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideNzIcons } from 'ng-zorro-antd/icon';
import { routes } from '../../app/app.routes';

import { Sider } from './sider';

describe('Sider', () => {
  let component: Sider;
  let fixture: ComponentFixture<Sider>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [Sider],
      providers: [provideRouter(routes), provideNzIcons([HomeOutline, TeamOutline])],
    }).compileComponents();

    fixture = TestBed.createComponent(Sider);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
    expect(component.items.map(item => item.link)).toEqual(['/os', '/os/userManagement']);
  });
});
