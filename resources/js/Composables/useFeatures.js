import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export function useFeatures() {
    const page = usePage();
    const features = computed(() => page.props.features || []);
    const hasFeature = (key) => !key || features.value.includes(key);

    return { features, hasFeature };
}
