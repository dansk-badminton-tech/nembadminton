<template>
    <span>
        <template v-for="(section, index) in sections" :key="index">
            <template v-if="index > 0"><br/>--------<br/></template>
            <b v-if="section.bold">{{ section.text }}</b>
            <template v-else>{{ section.text }}</template>
            <template v-for="(line, lineIndex) in section.lines" :key="lineIndex">{{ lineIndex === 0 ? ' ' : '' }}<br/>{{ line }}</template>
        </template>
    </span>
</template>

<script>
// Content of a placed player's validation tooltip; sections come from validationTooltipSections in helpers.js.
export default {
    name: "ValidationTooltip",
    props: {
        sections: {
            type: Array,
            required: true
        }
    }
}
</script>
