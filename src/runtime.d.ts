interface Window {
  send_to_editor?: (html: string) => void;
  trailupMaps?: {
    serviceEnabled: boolean;
    canManageOptions: boolean;
    settingsUrl: string;
    catalogUrl?: string;
    previewOrigin: string;
  };
}
