import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter, CardHeader } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import formations from '@/routes/formations';
import { BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { BookOpen, Clock, TrendingUp, Users } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Formations',
        href: ''
    },
];

interface Formation {
    id: number;
    title: string;
    slug: string;
    description: string;
    duration_hours: number;
    level: 'beginner' | 'intermediate' | 'advanced';
    status: string;
    category: {
        id: number;
        name: string;
    };
    creator: {
        id: number;
        name: string;
    };
    enrollments_count: number;
    completed_count: number;
}

interface FormationsIndexProps {
    formations: {
        data: Formation[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
}

const levelColors = {
    beginner: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
    intermediate: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300',
    advanced: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300',
};

const levelLabels = {
    beginner: 'Débutant',
    intermediate: 'Intermédiaire',
    advanced: 'Avancé',
};

export default function FormationsIndex({ formations: formationsData }: FormationsIndexProps) {
    const handleEnroll = (formationId: number) => {
        router.post('/enrollments', {
            formation_id: formationId,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Formations" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-6">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-3xl font-bold">Formations</h1>
                        <p className="text-muted-foreground">
                            Découvrez nos formations professionnelles en santé
                        </p>
                    </div>
                    <div className="text-sm text-muted-foreground">
                        {formationsData.total} formation{formationsData.total > 1 ? 's' : ''} disponible{formationsData.total > 1 ? 's' : ''}
                    </div>
                </div>

                {/* Formations Grid */}
                {formationsData.data.length === 0 ? (
                    <Card className="flex items-center justify-center p-12">
                        <div className="text-center">
                            <BookOpen className="mx-auto h-12 w-12 text-muted-foreground" />
                            <h3 className="mt-4 text-lg font-semibold">Aucune formation disponible</h3>
                            <p className="mt-2 text-sm text-muted-foreground">
                                Revenez plus tard pour découvrir nos formations
                            </p>
                        </div>
                    </Card>
                ) : (
                    <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        {formationsData.data.map((formation) => (
                            <Card key={formation.id} className="flex flex-col transition-all hover:shadow-lg">
                                <CardHeader>
                                    <div className="mb-2 flex items-start justify-between gap-2">
                                        <Badge variant="outline" className="shrink-0">
                                            {formation.category.name}
                                        </Badge>
                                        <Badge className={levelColors[formation.level]}>
                                            {levelLabels[formation.level]}
                                        </Badge>
                                    </div>
                                    <h3 className="line-clamp-2 text-xl font-semibold leading-tight">
                                        {formation.title}
                                    </h3>
                                </CardHeader>

                                <CardContent className="flex-1">
                                    <p className="line-clamp-3 text-sm text-muted-foreground">
                                        {formation.description}
                                    </p>

                                    <div className="mt-4 grid grid-cols-2 gap-3 text-sm">
                                        <div className="flex items-center gap-2 text-muted-foreground">
                                            <Clock className="h-4 w-4" />
                                            <span>{formation.duration_hours}h</span>
                                        </div>
                                        <div className="flex items-center gap-2 text-muted-foreground">
                                            <Users className="h-4 w-4" />
                                            <span>{formation.enrollments_count} inscrit{formation.enrollments_count > 1 ? 's' : ''}</span>
                                        </div>
                                        {formation.completed_count > 0 && (
                                            <>
                                                <div className="flex items-center gap-2 text-muted-foreground">
                                                    <TrendingUp className="h-4 w-4" />
                                                    <span>{formation.completed_count} terminé{formation.completed_count > 1 ? 's' : ''}</span>
                                                </div>
                                            </>
                                        )}
                                    </div>
                                </CardContent>

                                <CardFooter className="flex gap-2">
                                    <Link
                                        href={formations.show({ formation: formation.id }).url}
                                        className="flex-1"
                                    >
                                        <Button variant="outline" className="w-full">
                                            Voir détails
                                        </Button>
                                    </Link>
                                    <Button
                                        onClick={() => handleEnroll(formation.id)}
                                        className="flex-1"
                                    >
                                        S'inscrire
                                    </Button>
                                </CardFooter>
                            </Card>
                        ))}
                    </div>
                )}

                {/* Pagination */}
                {formationsData.last_page > 1 && (
                    <div className="mt-6 flex items-center justify-center gap-2">
                        {Array.from({ length: formationsData.last_page }, (_, i) => i + 1).map((page) => (
                            <Link
                                key={page}
                                href={`/formations?page=${page}`}
                                preserveScroll
                            >
                                <Button
                                    variant={page === formationsData.current_page ? 'default' : 'outline'}
                                    size="sm"
                                >
                                    {page}
                                </Button>
                            </Link>
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
