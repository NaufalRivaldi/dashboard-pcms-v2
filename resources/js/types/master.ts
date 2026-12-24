export type CodedRecord = {
    id: number;
    code: string;
    name: string;
    is_active: boolean;
};

export type RecordReference = {
    id: number;
    name: string;
};

export type RecordOption = RecordReference & {
    is_active: boolean;
};

export type Branch = CodedRecord & {
    latitude: string | null;
    longitude: string | null;
    region_id: number | null;
    sub_region_id: number | null;
    owner_id: number | null;
    region: RecordReference | null;
    sub_region: RecordReference | null;
    owner: RecordReference | null;
};

export type BranchOptions = {
    regions: RecordOption[];
    subRegions: RecordOption[];
    owners: RecordOption[];
};

export type Subject = {
    id: number;
    name: string;
    is_active: boolean;
    aliases: string[];
};

export type EducationLevel = {
    id: number;
    name: string;
    color: string | null;
    sort_order: number;
};

/** A branch on the map of the dashboard. */
export type BranchLocation = {
    id: number;
    code: string;
    name: string;
    region: string | null;
    latitude: number | null;
    longitude: number | null;
};
