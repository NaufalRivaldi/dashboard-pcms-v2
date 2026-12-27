import CodedRecordsPage from '@/components/master/coded-records-page';
import { translatable } from '@/lib/i18n';
import { destroy, index, status, store, update } from '@/routes/sub-regions';
import type { CodedRecord, Paginated, TableState } from '@/types';

type Props = {
    subRegions: Paginated<CodedRecord>;
    table: TableState;
};

const texts = {
    title: translatable('Sub-regions'),
    description: translatable('Manage the sub-regions branches belong to'),
    create: translatable('New sub-region'),
    edit: translatable('Edit sub-region'),
    remove: translatable('Delete sub-region'),
    hint: translatable('Sub-regions group branches in reports and analysis.'),
    empty: translatable('No sub-regions found.'),
};

export default function SubRegionsIndex({ subRegions, table }: Props) {
    return (
        <CodedRecordsPage
            rows={subRegions}
            table={table}
            texts={texts}
            routes={{ store, update, destroy, status }}
        />
    );
}

SubRegionsIndex.layout = {
    breadcrumbs: [
        {
            title: texts.title,
            href: index(),
        },
    ],
};
