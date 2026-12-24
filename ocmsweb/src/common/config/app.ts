export interface AppAnimation {
  /** 动画时长（毫秒） */
  duration: number;
  /** 动画缓动曲线 */
  easing: string;
}

export interface AppConfig {
  name: string;
  version: string;
  animation: AppAnimation;
}

export class App {
  private static readonly config: AppConfig = {
    name: 'OCMS',
    version: '1.0',
    // 与 NG-ZORRO 官方主题动效保持一致：基础时长 0.2s + ease-in-out
    animation: { duration: 200, easing: 'cubic-bezier(0.645, 0.045, 0.355, 1)' },
  };

  static getConfig(): AppConfig {
    return App.config;
  }

  static getName(): string {
    return App.config.name;
  }

  static getVersion(): string {
    return App.config.version;
  }

  static getAnimation(): AppAnimation {
    return App.config.animation;
  }

  static getAnimationDuration(): string {
    return `${App.config.animation.duration}ms`;
  }

  static getAnimationEasing(): string {
    return App.config.animation.easing;
  }

  /** 将全局动画参数写入 CSS 变量 --ocms-duration / --ocms-ease，供全项目统一样式调用 */
  static applyAnimationVars(root: HTMLElement): void {
    root.style.setProperty('--ocms-duration', App.getAnimationDuration());
    root.style.setProperty('--ocms-ease', App.getAnimationEasing());
  }
}
