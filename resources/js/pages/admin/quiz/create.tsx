import { Head } from '@inertiajs/react';

interface Formation {
    id: number;
    title: string;
    // Add other fields as needed
}

interface Props {
    formations: Formation[];
}

export default function Create({ formations }: Props) {
    return (
        <>
            <Head title="Create Quiz" />
            <div>Create Quiz Page - {formations.length} formations</div>
        </>
    );
}
