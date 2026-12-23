import { Component, signal } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { NzContentComponent, NzFooterComponent, NzHeaderComponent, NzLayoutComponent, NzSiderComponent } from 'ng-zorro-antd/layout';
import { Header } from '../../components/header/header';
import { Sider } from '../../components/sider/sider';
import { Footer } from '../../components/footer/footer';

@Component({
  selector: 'app-os',
  imports: [
    NzLayoutComponent,
    NzHeaderComponent,
    NzSiderComponent,
    NzContentComponent,
    NzFooterComponent,
    Header,
    Sider,
    Footer,
    RouterOutlet,
  ],
  templateUrl: './os.html',
  styleUrl: './os.css',
})
export class Os {
  readonly siderCollapsed = signal(false);

  toggleSider(): void {
    this.siderCollapsed.update(collapsed => !collapsed);
  }
}
