export type RouteMapAttributes = {
  source: 'catalog' | 'publisher' | 'collection';
  sourceId: string;
  collectionItems: import('../../api/generated').CollectionManifestDto['items'];
  embedId: string;
  title: string;
  previewId: number;
  canonicalUrl: string;
  language: 'pl' | 'en';
  /** Legacy values remain readable; the widget always renders light. */
  theme: 'auto' | 'light' | 'dark';
  height: 0 | 350 | 450 | 550;
  alignment: 'left' | 'center' | 'right';
  showMetrics: boolean;
  showTitle: boolean;
  showProfile: boolean;
  showCaption: boolean;
  localMapId: number;
  previewUrl: string;
  previewSrcSet: string;
  pendingUrl: string;
  metrics: {
    distanceM?: number;
    durationMin?: number;
    ascentM?: number | null;
    descentM?: number | null;
  };
};
