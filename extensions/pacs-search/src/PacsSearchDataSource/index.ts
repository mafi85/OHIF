import { DicomMetadataStore, IWebApiDataSource } from '@ohif/core';
import OHIF from '@ohif/core';

import { searchStudies } from './api';
import { loadStudyInstances } from './loadStudyInstances';
import { decodeStudyUid, encodeStudyUid, PacsSource } from './studyUid';
import { appendFrameQueryToImageId } from '../utils/appendFrameQueryToImageId';

const metadataProvider = OHIF.classes.MetadataProvider;
const { EVENTS } = DicomMetadataStore;

/** DB values may be "YYYYMMDD" (ORdicomDB) or "YYYY-MM-DD[ HH:mm:ss]" (QXLinkDB). */
function normalizeDate(value: string | null | undefined): string {
  if (!value) {
    return '';
  }
  const isoMatch = value.match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (isoMatch) {
    return `${isoMatch[1]}${isoMatch[2]}${isoMatch[3]}`;
  }
  return value.slice(0, 8);
}

export interface PacsSearchDataSourceConfig {
  name: string;
  friendlyName?: string;
  /** Base URL of the server-php/ deployment, e.g. "http://localhost/dicom-api" (no trailing slash). */
  apiRoot: string;
  /** Which PacsDBBrowser-compatible database this configured source targets. */
  source: PacsSource;
}

// Tracks which studies already had their instances fetched+parsed this session,
// so re-opening the same study doesn't re-download every file.
const loadedStudies = new Set<string>();

function createPacsSearchApi(config: PacsSearchDataSourceConfig) {
  const { apiRoot, source } = config;

  const implementation = {
    initialize: () => {},

    query: {
      studies: {
        mapParams: () => {},
        search: async (params = {}) => {
          const rows = await searchStudies(apiRoot, source, {
            q: params.patientName || params.studyDescription,
            patientId: params.patientId,
            patientName: params.patientName,
            dateFrom: params.startDate,
            dateTo: params.endDate,
            modality: params.modalitiesInStudy,
          });

          return rows.map(row => ({
            studyInstanceUid: encodeStudyUid(row.source, row.studyKey),
            date: normalizeDate(row.studyDate),
            time: '',
            accession: '',
            mrn: row.patientId || '',
            patientName: row.patientName || '',
            patientBirthDate: normalizeDate(row.patientBirthDate),
            instances: 0,
            description: row.studyDescription || row.info || '',
            modalities: row.modality || '',
          }));
        },
        processResults: () => {
          console.warn('PacsSearch QUERY processResults not implemented');
        },
      },
      series: {
        search: studyInstanceUID => {
          const study = DicomMetadataStore.getStudy(studyInstanceUID);
          if (!study) {
            return [];
          }
          return study.series.map(aSeries => {
            const firstInstance = aSeries?.instances[0];
            return {
              studyInstanceUid: studyInstanceUID,
              seriesInstanceUid: firstInstance.SeriesInstanceUID,
              modality: firstInstance.Modality,
              seriesNumber: firstInstance.SeriesNumber,
              seriesDate: firstInstance.SeriesDate,
              numSeriesInstances: aSeries.instances.length,
              description: firstInstance.SeriesDescription,
            };
          });
        },
      },
      instances: {
        search: () => {
          console.warn('PacsSearch QUERY instances SEARCH not implemented');
        },
      },
    },

    retrieve: {
      directURL: params => {
        const { instance, tag, defaultType } = params;
        const value = instance[tag];
        if (value instanceof Array && value[0] instanceof ArrayBuffer) {
          return URL.createObjectURL(new Blob([value[0]], { type: defaultType }));
        }
      },
      series: {
        metadata: async ({ StudyInstanceUID, madeInClient = false } = {}) => {
          if (!StudyInstanceUID) {
            throw new Error('Unable to query for SeriesMetadata without StudyInstanceUID');
          }

          if (!loadedStudies.has(StudyInstanceUID)) {
            const decoded = decodeStudyUid(StudyInstanceUID);
            if (!decoded) {
              throw new Error(`Not a PACS-search StudyInstanceUID: ${StudyInstanceUID}`);
            }
            await loadStudyInstances(apiRoot, decoded.source, decoded.studyKey, StudyInstanceUID);
            loadedStudies.add(StudyInstanceUID);
          }

          const study = DicomMetadataStore.getStudy(StudyInstanceUID, madeInClient);

          DicomMetadataStore._broadcastEvent(EVENTS.SERIES_ADDED, {
            StudyInstanceUID,
            madeInClient,
          });

          study.series.forEach(aSeries => {
            const { SeriesInstanceUID } = aSeries;
            const isMultiframe = aSeries.instances[0].NumberOfFrames > 1;

            aSeries.instances.forEach((instance, index) => {
              const { url: imageId, SOPInstanceUID } = instance;

              metadataProvider.addImageIdToUIDs(imageId, {
                StudyInstanceUID,
                SeriesInstanceUID,
                SOPInstanceUID,
                frameNumber: isMultiframe ? index + 1 : 1,
              });
            });

            DicomMetadataStore._broadcastEvent(EVENTS.INSTANCES_ADDED, {
              StudyInstanceUID,
              SeriesInstanceUID,
              madeInClient,
            });
          });
        },
      },
    },

    store: {
      dicom: () => {
        console.warn('PacsSearch datasource is read-only; store.dicom not implemented');
      },
    },

    getImageIdsForDisplaySet(displaySet) {
      const images = displaySet.images;
      const imageIds = [];
      if (!images) {
        return imageIds;
      }
      displaySet.images.forEach(instance => {
        const NumberOfFrames = instance.NumberOfFrames;
        if (NumberOfFrames > 1) {
          for (let i = 1; i <= NumberOfFrames; i++) {
            imageIds.push(this.getImageIdsForInstance({ instance, frame: i }));
          }
        } else {
          imageIds.push(this.getImageIdsForInstance({ instance }));
        }
      });
      return imageIds;
    },

    getImageIdsForInstance({ instance, frame }) {
      const { StudyInstanceUID, SeriesInstanceUID } = instance;
      const SOPInstanceUID = instance.SOPInstanceUID || instance.SopInstanceUID;
      const storedInstance = DicomMetadataStore.getInstance(
        StudyInstanceUID,
        SeriesInstanceUID,
        SOPInstanceUID
      );

      const baseImageId = storedInstance?.url || instance.url;
      if (!baseImageId) {
        return;
      }

      const numberOfFrames = Number(storedInstance?.NumberOfFrames || instance.NumberOfFrames) || 1;
      if (numberOfFrames > 1) {
        return appendFrameQueryToImageId(baseImageId, frame !== undefined ? frame : 1);
      }
      return baseImageId;
    },

    deleteStudyMetadataPromise() {
      console.log('deleteStudyMetadataPromise not implemented');
    },

    getStudyInstanceUIDs: ({ params, query }) => {
      const { StudyInstanceUIDs: paramsStudyInstanceUIDs } = params;
      const queryStudyInstanceUIDs = query.getAll('StudyInstanceUIDs');
      const StudyInstanceUIDs = queryStudyInstanceUIDs || paramsStudyInstanceUIDs;
      return StudyInstanceUIDs && Array.isArray(StudyInstanceUIDs)
        ? StudyInstanceUIDs
        : [StudyInstanceUIDs];
    },
  };

  return IWebApiDataSource.create(implementation);
}

export { createPacsSearchApi };
