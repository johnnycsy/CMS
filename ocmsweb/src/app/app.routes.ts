import { Routes } from '@angular/router';
import { Login } from '../view/login/login';
import { Os } from '../view/os/os';
import { Error404 } from '../view/error/error-404/error-404';
import { Home } from '../view/os/home/home';
import { UserManagement } from '../view/os/user-management/user-management';

export const osRoutes: Routes = [
  { path: '', component: Home, data: { titleKey: 'menu.home', icon: 'home' } },
  { path: 'userManagement', component: UserManagement, data: { titleKey: 'menu.userManagement', icon: 'team' } },
];

export const routes: Routes = [
  { path: '', component: Login },
  { path: 'os', component: Os, children: osRoutes },
  { path: '**', component: Error404 },
];
