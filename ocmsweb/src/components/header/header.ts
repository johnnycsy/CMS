import { Component, inject, input, output } from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { NzButtonModule } from 'ng-zorro-antd/button';
import { NzDropdownModule } from 'ng-zorro-antd/dropdown';
import { NzIconModule } from 'ng-zorro-antd/icon';
import { NzMessageService } from 'ng-zorro-antd/message';
import { I18n, I18nSwitch } from '../../common/i18n/i18n';
import { ThemeSwitchControl } from '../../common/theme/theme-switch';

@Component({
  selector: 'app-header',
  imports: [RouterLink, NzButtonModule, NzDropdownModule, NzIconModule, ThemeSwitchControl, I18nSwitch],
  templateUrl: './header.html',
  styleUrl: './header.css',
})
export class Header {
  private readonly router = inject(Router);
  private readonly message = inject(NzMessageService);

  readonly i18n = inject(I18n);
  readonly collapsed = input(false);
  readonly toggleSider = output<void>();

  logout(): void {
    this.message.success(this.i18n.t('common.logoutSuccess'));
    void this.router.navigateByUrl('/');
  }
}
