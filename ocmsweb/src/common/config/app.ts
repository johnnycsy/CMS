export interface AppConfig {
  name: string;
  version: string;
}

export class App {
  private static readonly config: AppConfig = {
    name: 'OCMS',
    version: '1.0',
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
}
