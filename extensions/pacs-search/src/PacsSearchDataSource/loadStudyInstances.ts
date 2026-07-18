import dcmjs from 'dcmjs';
import dicomImageLoader from '@cornerstonejs/dicom-image-loader';
import { DicomMetadataStore } from '@ohif/core';

import { imageFileUrl, listStudyFiles } from './api';
import { PacsSource } from './studyUid';

/**
 * Downloads every DICOM (Part10) file of a study from image.php, parses it
 * with dcmjs (same approach as platform/app/src/routes/Local/dicomFileLoader.js
 * for locally-dropped files) and registers it with DicomMetadataStore so the
 * rest of OHIF (StudyBrowser, viewport, etc.) can treat it exactly like any
 * other already-loaded study.
 *
 * The StudyInstanceUID embedded in the files themselves is intentionally
 * overwritten with the synthetic `studyInstanceUid` that was handed out by
 * query.studies.search(), since QXLinkDB/ORdicomDB can't guarantee that value
 * to be present/stable (see studyUid.ts).
 */
export async function loadStudyInstances(
  apiRoot: string,
  source: PacsSource,
  studyKey: string,
  studyInstanceUid: string
): Promise<void> {
  const { files } = await listStudyFiles(apiRoot, source, studyKey);

  await Promise.all(
    files.map(async file => {
      const url = imageFileUrl(apiRoot, source, studyKey, file);
      const response = await fetch(url);
      if (!response.ok) {
        console.warn(`Failed to fetch ${url}: ${response.status} ${response.statusText}`);
        return;
      }
      const arrayBuffer = await response.arrayBuffer();

      const blob = new Blob([arrayBuffer], { type: 'application/dicom' });
      const imageId = dicomImageLoader.wadouri.fileManager.add(blob);

      const dicomData = dcmjs.data.DicomMessage.readFile(arrayBuffer);
      const dataset = dcmjs.data.DicomMetaDictionary.naturalizeDataset(dicomData.dict);

      dataset.url = imageId;
      dataset._meta = dcmjs.data.DicomMetaDictionary.namifyDataset(dicomData.meta);
      dataset.AvailableTransferSyntaxUID =
        dataset.AvailableTransferSyntaxUID || dataset._meta.TransferSyntaxUID?.Value?.[0];

      // Force all instances of this study under the UID promised by studies.search().
      dataset.StudyInstanceUID = studyInstanceUid;

      DicomMetadataStore.addInstance(dataset);
    })
  );
}
