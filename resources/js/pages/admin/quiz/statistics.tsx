import { Head } from '@inertiajs/react';

interface Props {
    stats: any;
}

export default function Statistics({ stats }: Props) {
    return (
        <>
            <Head title="Quiz Statistics" />
            <div>Quiz Statistics Page</div>
        </>
    );
}
