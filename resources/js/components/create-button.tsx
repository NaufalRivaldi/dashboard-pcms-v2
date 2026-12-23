import { Plus } from 'lucide-react';
import { Button } from '@/components/ui/button';

type Props = {
    label: string;
    onClick: () => void;
};

export default function CreateButton({ label, onClick }: Props) {
    return (
        <Button className="w-full sm:w-auto" onClick={onClick}>
            <Plus />
            {label}
        </Button>
    );
}
