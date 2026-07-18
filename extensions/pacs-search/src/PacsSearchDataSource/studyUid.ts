/**
 * QXLinkDB has no StudyInstanceUID column and ORdicomDB's column can't be
 * trusted to always be a valid/stable DICOM UID (it's blanked out on
 * "delete"). We therefore mint our own stable, self-describing identifier
 * from (source, studyKey) so that:
 *  - it can be used as the public StudyInstanceUID throughout the OHIF UI/URL
 *  - retrieve.series.metadata() can recover (source, studyKey) from it alone,
 *    without depending on the search step having run first in this session
 *    (e.g. supports deep-linking).
 */

const PREFIX = 'pacs';

export type PacsSource = 'qx' | 'or';

export function encodeStudyUid(source: PacsSource, studyKey: string): string {
  return `${PREFIX}-${source}-${encodeURIComponent(studyKey)}`;
}

export function decodeStudyUid(
  studyInstanceUid: string
): { source: PacsSource; studyKey: string } | null {
  const parts = studyInstanceUid.split('-');
  if (parts.length < 3 || parts[0] !== PREFIX) {
    return null;
  }
  const source = parts[1] as PacsSource;
  if (source !== 'qx' && source !== 'or') {
    return null;
  }
  const encodedKey = parts.slice(2).join('-');
  return { source, studyKey: decodeURIComponent(encodedKey) };
}
