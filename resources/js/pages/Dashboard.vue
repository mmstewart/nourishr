<script setup lang="ts">
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import {
    Card,
    CardAction,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

import ChartArea from '@/components/ChartArea.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Progress } from '@/components/ui/progress';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Apple,
    BicepsFlexed,
    CircleCheck,
    CirclePlus,
    Flame,
    PieChart,
    Scale,
    TrendingDown,
    TrendingUp,
    TriangleAlert,
    Utensils,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

const props = defineProps<{
    latestWeight: number | null;
    weightChart: { date: string; weight: number }[];
    today: string;
}>();

const page = usePage();
const user = page.props.auth.user;

const showSuccessMessage = ref(false);

const weightStats = computed(() => {
    const { start_weight: start, goal_weight: goal, daily_adjustment: adjustment } = user.weight_goal;

    const current = props.latestWeight ?? start;

    // The goal's calorie adjustment says which way it's headed, so this doesn't depend on goal ids
    const isLosing = adjustment < 0;
    const isGaining = adjustment > 0;
    const isMaintaining = adjustment === 0;

    const totalChangeNeeded = goal - start;
    const actualChangeMade = current - start;

    let progressValue = 0;

    if (isMaintaining || totalChangeNeeded === 0) {
        progressValue = 100;
    } else {
        const rawProgress = (actualChangeMade / totalChangeNeeded) * 100;

        progressValue = Math.min(Math.max(rawProgress, 0), 100);
    }

    const lbsToGoal = Math.abs(current - goal).toFixed(2);

    let label = '';

    if (isMaintaining) {
        label = 'Staying on track';
    } else {
        label = `${current > goal ? 'left to lose' : 'left to gain'}`;
    }

    return {
        currentDisplay: current,
        progress: progressValue,
        lbsToGoal,
        isLosing,
        isGaining,
        isMaintaining,
        statusLabel: label,
    };
});

const todayEntries = computed(() => {
    return (user.nutrition_entries || []).filter((entry) => entry.date === props.today);
});

const totalEatenCalories = computed(() => {
    return todayEntries.value.reduce((total, entry) => total + (entry.calories || 0), 0);
});

const calorieProgress = computed(() => {
    const target = user.weight_goal.target_calories;

    return target > 0 ? Math.min((totalEatenCalories.value / target) * 100, 100) : 0;
});

const kcalRemaining = computed(() => {
    return Math.max(user.weight_goal.target_calories - totalEatenCalories.value, 0);
});

const caloriesOver = computed(() => Math.max(totalEatenCalories.value - user.weight_goal.target_calories, 0));

const formatMacro = (key: 'protein' | 'carbohydrates' | 'fats') => {
    const total = todayEntries.value.reduce((total, entry) => total + Number(entry[key] || 0), 0);

    return parseFloat(total.toFixed(2));
};

const totalProtein = computed(() => formatMacro('protein'));
const totalCarbohydrates = computed(() => formatMacro('carbohydrates'));
const totalFats = computed(() => formatMacro('fats'));

const proteinProgress = computed(() => Math.min((totalProtein.value / user.weight_goal.protein_grams) * 100, 100));

const carbohydratesProgress = computed(() =>
    Math.min((totalCarbohydrates.value / user.weight_goal.carb_grams) * 100, 100),
);

const fatsProgress = computed(() => Math.min((totalFats.value / user.weight_goal.fat_grams) * 100, 100));

const proteinOver = computed(() => totalProtein.value > user.weight_goal.protein_grams);
const carbohydratesOver = computed(() => totalCarbohydrates.value > user.weight_goal.carb_grams);
const fatsOver = computed(() => totalFats.value > user.weight_goal.fat_grams);

const macrosOverCount = computed(
    () => [proteinOver.value, carbohydratesOver.value, fatsOver.value].filter(Boolean).length,
);

const weightConfig = {
    weight: { label: 'Weight', color: '#2563eb' },
};

const mealOrder = ['breakfast', 'lunch', 'dinner', 'snack'];

// Today's entries grouped by meal, in the order meals happen
const todayMeals = computed(() =>
    mealOrder
        .map((meal) => {
            const entries = todayEntries.value.filter((entry) => entry.meal_type === meal);

            return {
                meal,
                label: meal.charAt(0).toUpperCase() + meal.slice(1),
                entries,
                calories: entries.reduce((total, entry) => total + (entry.calories || 0), 0),
            };
        })
        .filter((group) => group.entries.length > 0),
);

watch(
    () => page.props.flash.success,
    (newMessage) => {
        if (newMessage) {
            showSuccessMessage.value = true;

            setTimeout(() => {
                showSuccessMessage.value = false;
            }, 5000);
        }
    },
    { immediate: true },
);
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <template #actions>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button class="cursor-pointer bg-green-500 hover:bg-green-400 dark:text-white">
                        <CirclePlus class="size-4" />
                        Log
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent class="w-40" align="end">
                    <DropdownMenuItem class="cursor-pointer" as-child>
                        <a href="/weight-entries/create">
                            <Scale class="size-4" />
                            Weight Entry
                        </a>
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem class="cursor-pointer" as-child>
                        <a href="/nutrition-entries/create">
                            <Apple class="size-4" />
                            Nutrition Entry
                        </a>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </template>
        <div v-if="showSuccessMessage" class="fixed right-4 bottom-4 z-50 w-full max-w-md">
            <Alert>
                <CircleCheck class="stroke-green-500" />
                <AlertTitle class="text-green-500">Thank you for the feedback!</AlertTitle>
                <AlertDescription>
                    {{ page.props.flash.success }}
                </AlertDescription>
            </Alert>
        </div>
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-md p-4">
            <div
                class="grid auto-rows-min gap-4 *:data-[slot=card]:bg-linear-to-t *:data-[slot=card]:from-primary/5 *:data-[slot=card]:to-card *:data-[slot=card]:shadow-xs lg:grid-cols-3 dark:*:data-[slot=card]:bg-card">
                <Card class="@container/card">
                    <CardHeader>
                        <CardDescription>Today's Calories</CardDescription>
                        <CardTitle class="text-2xl font-semibold tabular-nums @[250px]/card:text-3xl">
                            {{ totalEatenCalories }} kcal
                        </CardTitle>
                        <CardAction>
                            <Flame class="mr-1 size-4.5" />
                        </CardAction>
                    </CardHeader>
                    <CardContent class="mt-auto">
                        <div class="mb-2 flex justify-between">
                            <span class="text-sm text-muted-foreground">Daily target</span>
                            <span class="text-sm font-medium tabular-nums">
                                {{ user.weight_goal.target_calories }} kcal
                            </span>
                        </div>
                        <Progress
                            :model-value="calorieProgress"
                            class="w-full"
                            :class="{
                                '[&>div]:hidden': calorieProgress <= 0,
                                '[&>div]:bg-red-500': caloriesOver > 0,
                            }" />
                    </CardContent>
                    <CardFooter class="text-sm">
                        <div v-if="caloriesOver > 0" class="flex items-center gap-2 font-medium text-red-500">
                            <TriangleAlert class="size-4.5" />
                            {{ caloriesOver }} kcal over
                        </div>
                        <div v-else class="flex items-center gap-2 font-medium">
                            <TrendingUp class="size-4.5 text-green-500" />
                            {{ kcalRemaining }} kcal remaining
                        </div>
                    </CardFooter>
                </Card>
                <Card class="@container/card">
                    <CardHeader>
                        <CardDescription>Today's Macros</CardDescription>
                        <CardAction>
                            <PieChart class="mr-1 size-4.5" />
                        </CardAction>
                    </CardHeader>
                    <CardContent class="mt-auto">
                        <div class="space-y-4">
                            <div>
                                <div class="mb-2 flex justify-between">
                                    <span class="text-sm text-muted-foreground">Protein</span>
                                    <span class="text-sm font-medium tabular-nums">
                                        {{ totalProtein }}g / {{ user.weight_goal.protein_grams }}g
                                    </span>
                                </div>
                                <Progress
                                    :model-value="proteinProgress"
                                    class="w-full"
                                    :class="{
                                        '[&>div]:hidden': proteinProgress <= 0,
                                        '[&>div]:bg-red-500': proteinOver,
                                    }" />
                            </div>
                            <div>
                                <div class="mb-2 flex justify-between">
                                    <span class="text-sm text-muted-foreground">Carbohydrates</span>
                                    <span class="text-sm font-medium tabular-nums">
                                        {{ totalCarbohydrates }}g / {{ user.weight_goal.carb_grams }}g
                                    </span>
                                </div>
                                <Progress
                                    :model-value="carbohydratesProgress"
                                    class="w-full"
                                    :class="{
                                        '[&>div]:hidden': carbohydratesProgress <= 0,
                                        '[&>div]:bg-red-500': carbohydratesOver,
                                    }" />
                            </div>
                            <div>
                                <div class="mb-2 flex justify-between">
                                    <span class="text-sm text-muted-foreground">Fat</span>
                                    <span class="text-sm font-medium tabular-nums">
                                        {{ totalFats }}g / {{ user.weight_goal.fat_grams }}g
                                    </span>
                                </div>
                                <Progress
                                    :model-value="fatsProgress"
                                    class="w-full"
                                    :class="{
                                        '[&>div]:hidden': fatsProgress <= 0,
                                        '[&>div]:bg-red-500': fatsOver,
                                    }" />
                            </div>
                        </div>
                    </CardContent>
                    <CardFooter class="text-sm">
                        <div v-if="macrosOverCount > 0" class="flex items-center gap-2 font-medium text-red-500">
                            <TriangleAlert class="size-4.5" />
                            {{ macrosOverCount }} of 3 over target
                        </div>
                        <div v-else class="flex items-center gap-2 font-medium">
                            <TrendingUp class="size-4.5 text-green-500" />
                            All within target
                        </div>
                    </CardFooter>
                </Card>
                <Card class="@container/card">
                    <CardHeader>
                        <CardDescription>Weight</CardDescription>
                        <CardTitle class="text-2xl font-semibold tabular-nums @[250px]/card:text-3xl">
                            {{ weightStats.currentDisplay }} lbs
                        </CardTitle>
                        <CardAction>
                            <Scale class="mr-1 size-4.5" />
                        </CardAction>
                    </CardHeader>
                    <CardContent class="mt-auto">
                        <div class="mb-2 flex justify-between">
                            <span class="text-sm text-muted-foreground">{{ user.weight_goal.start_weight }} lbs</span>
                            <span class="text-sm font-medium tabular-nums">{{ user.weight_goal.goal_weight }} lbs</span>
                        </div>
                        <Progress
                            :model-value="weightStats.progress"
                            class="w-full"
                            :class="{
                                '[&>div]:hidden': weightStats.progress <= 0,
                            }" />
                    </CardContent>
                    <CardFooter class="text-sm">
                        <div class="flex items-center gap-2 font-medium">
                            <TrendingDown v-if="weightStats.isLosing" class="size-4.5 text-blue-500" />
                            <TrendingUp v-else-if="weightStats.isGaining" class="size-4.5 text-green-500" />
                            <BicepsFlexed v-else class="size-4.5 text-purple-500" />
                            <span>
                                {{ weightStats.lbsToGoal }} lbs
                                {{ weightStats.statusLabel }}
                            </span>
                        </div>
                    </CardFooter>
                </Card>
            </div>
            <div class="grid gap-4 lg:grid-cols-3">
                <ChartArea
                    title="Weight"
                    description="Last 30 days"
                    :data="weightChart"
                    :config="weightConfig"
                    dataKey="weight"
                    abbreviation="(lbs)"
                    class="lg:col-span-2">
                    <Button variant="outline" size="sm" as-child class="sm:ml-auto">
                        <Link href="/weight-entries">View all</Link>
                    </Button>
                </ChartArea>
                <Card class="@container/card gap-0 py-0">
                    <CardHeader class="flex items-center gap-2 space-y-0 border-b py-5 sm:flex-row">
                        <div class="grid flex-1 gap-1">
                            <CardTitle>Today's Meals</CardTitle>
                            <CardDescription>{{ totalEatenCalories }} kcal logged</CardDescription>
                        </div>
                        <Button variant="outline" size="sm" as-child>
                            <Link href="/nutrition-entries">View all</Link>
                        </Button>
                    </CardHeader>
                    <CardContent class="flex-1 overflow-y-auto p-6 lg:max-h-75">
                        <div
                            v-if="!todayMeals.length"
                            class="flex h-full flex-col items-center justify-center gap-3 py-8 text-center">
                            <Utensils class="size-6 text-muted-foreground" />
                            <p class="text-sm text-muted-foreground">Nothing logged yet today.</p>
                            <Button size="sm" as-child class="bg-green-500 hover:bg-green-400 dark:text-white">
                                <Link href="/nutrition-entries/create">Log a meal</Link>
                            </Button>
                        </div>
                        <div v-else class="space-y-5">
                            <div v-for="group in todayMeals" :key="group.meal">
                                <div class="mb-2 flex justify-between text-sm font-medium">
                                    <span>{{ group.label }}</span>
                                    <span class="tabular-nums">{{ group.calories }} kcal</span>
                                </div>
                                <ul class="space-y-1">
                                    <li
                                        v-for="entry in group.entries"
                                        :key="entry.id"
                                        class="flex justify-between gap-4 text-sm text-muted-foreground">
                                        <span class="truncate">{{ entry.food_item }}</span>
                                        <span class="shrink-0 tabular-nums">{{ entry.calories }} kcal</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
