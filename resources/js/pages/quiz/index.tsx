import { Head } from '@inertiajs/react';

interface Quiz {
    id: number;
    title: string;
    description: string;
    // Add other fields as needed
}

interface Props {
    quizzes: {
        data: Quiz[];
        // pagination fields
    };
}

export default function Index({ quizzes }: Props) {
    return (
        <>
            <Head title="Quizzes" />
            <div>Quiz Index Page</div>
            {quizzes.data.map((quiz) => (
                <div key={quiz.id}>{quiz.title}</div>
            ))}
        </>
    );
}
