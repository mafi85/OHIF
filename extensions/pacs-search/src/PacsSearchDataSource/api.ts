import { PacsSource } from './studyUid';

export interface PacsSearchRow {
  source: PacsSource;
  studyKey: string;
  patientId: string | null;
  patientName: string | null;
  patientBirthDate: string | null;
  patientSex: string | null;
  studyDate: string | null;
  modality: string | null;
  studyDescription: string | null;
  info: string | null;
  studyInstanceUid: string | null;
}

export interface PacsStudyFiles {
  source: PacsSource;
  studyKey: string;
  files: string[];
}

async function fetchJson(url: string) {
  const response = await fetch(url);
  if (!response.ok) {
    const body = await response.text().catch(() => '');
    throw new Error(`PACS API request failed (${response.status} ${response.statusText}): ${body}`);
  }
  return response.json();
}

export function searchStudies(
  apiRoot: string,
  source: PacsSource,
  params: Record<string, string | undefined>
): Promise<PacsSearchRow[]> {
  const query = new URLSearchParams({ source });
  Object.entries(params).forEach(([key, value]) => {
    if (value) {
      query.set(key, value);
    }
  });
  return fetchJson(`${apiRoot}/search.php?${query.toString()}`);
}

export function listStudyFiles(
  apiRoot: string,
  source: PacsSource,
  studyKey: string
): Promise<PacsStudyFiles> {
  const query = new URLSearchParams({ source, studyKey });
  return fetchJson(`${apiRoot}/study-files.php?${query.toString()}`);
}

export function imageFileUrl(
  apiRoot: string,
  source: PacsSource,
  studyKey: string,
  file: string
): string {
  const query = new URLSearchParams({ source, studyKey, file });
  return `${apiRoot}/image.php?${query.toString()}`;
}
