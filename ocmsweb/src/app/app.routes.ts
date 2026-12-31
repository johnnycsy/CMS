import { Routes } from '@angular/router';
import { Login } from '../view/login/login';
import { Os } from '../view/os/os';
import { Error404 } from '../view/error/error-404/error-404';
import { Home } from '../view/os/home/home';
import { UserManagement } from '../view/os/user-management/user-management';
import { Nav } from '../view/nav/nav';

// OS 路由清单
export const osRoutes: Routes = [
  { path: '', component: Home, data: { group: 'overview', titleKey: 'menu.home', icon: 'home' } },
  {
    path: 'userManagement',
    component: UserManagement,
    data: { group: 'system', titleKey: 'menu.userManagement', icon: 'team' },
  },
];

// 项目路由清单
export const routes: Routes = [
  { path: '', component: Home },
  { path: 'navigation', component: Nav },
  { path: 'login', component: Login },
  { path: 'os', component: Os, children: osRoutes },
  { path: '**', component: Error404 },
];
