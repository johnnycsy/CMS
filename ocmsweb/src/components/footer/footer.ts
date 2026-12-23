import { Component, inject } from '@angular/core';
import { I18n } from '../../common/i18n/i18n';

@Component({
  selector: 'app-footer',
  imports: [],
  templateUrl: './footer.html',
  styleUrl: './footer.css',
})
export class Footer {
  readonly i18n = inject(I18n);
  /** 页脚版权年份动态范围：起始年份 - 当前年份 */
  readonly copyrightYears = `${2020} - ${new Date().getFullYear()}`;
}
