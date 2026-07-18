import { createPacsSearchApi } from './PacsSearchDataSource';

function getDataSourcesModule() {
  return [
    {
      name: 'pacsSearch',
      type: 'webApi',
      createDataSource: createPacsSearchApi,
    },
  ];
}

export default getDataSourcesModule;
