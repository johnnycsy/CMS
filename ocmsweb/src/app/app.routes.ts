import { Routes } from '@angular/router';
import { Login } from '../view/login/login';
import { Os } from '../view/os/os';
import { Error404 } from '../view/error/error-404/error-404';

const osRoutes: Routes = [];

export const routes: Routes = [
  { path: '', component: Login },
  { path: 'os', component: Os, children: osRoutes },
  { path: '**', component: Error404 },
];
