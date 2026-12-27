import CodedRecordsPage from '@/components/master/coded-records-page';
import { translatable } from '@/lib/i18n';
import { destroy, index, status, store, update } from '@/routes/regions';
import type { CodedRecord, Paginated, TableState } from '@/types';

type Props = {
    regions: Paginated<CodedRecord>;
    table: TableState;
};

const texts = {
    title: translatable('Regions'),
    description: translatable('Manage the regions branches belong to'),
    create: translatable('New region'),
    edit: translatable('Edit region'),
    remove: translatable('Delete region'),
    hint: translatable('Regions group branches in reports and analysis.'),
    empty: translatable('No regions found.'),
};

export default function RegionsIndex({ regions, table }: Props) {
    return (
        <CodedRecordsPage
            rows={regions}
            table={table}
            texts={texts}
            routes={{ store, update, destroy, status }}
        />
    );
}

RegionsIndex.layout = {
    breadcrumbs: [
        {
            title: texts.title,
            href: index(),
        },
    ],
};
