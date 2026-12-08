import { createReduxStore, register } from '@wordpress/data';
import type { LibraryMap } from '../api/client';

type State = { maps: LibraryMap[] };
type Action = { type: 'RECEIVE'; maps: LibraryMap[] } | { type: 'UPSERT'; map: LibraryMap };
export const libraryStore = createReduxStore('trailup/maps', {
  reducer(state: State = { maps: [] }, action: Action): State {
    switch (action.type) {
      case 'RECEIVE':
        return { maps: action.maps };
      case 'UPSERT':
        return {
          maps: [
            action.map,
            ...state.maps.filter((map) => map.localMapId !== action.map.localMapId),
          ],
        };
      default:
        return state;
    }
  },
  actions: {
    receive(maps: LibraryMap[]): Action {
      return { type: 'RECEIVE', maps };
    },
    upsert(map: LibraryMap): Action {
      return { type: 'UPSERT', map };
    },
  },
  selectors: {
    getMaps(state: State): LibraryMap[] {
      return state.maps;
    },
  },
});
register(libraryStore);
