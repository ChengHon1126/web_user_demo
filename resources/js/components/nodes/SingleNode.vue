<template>
	<div class="single-node node-G">
		<Handle type="target" position="top" id="top" />
		<Handle type="target" position="right" id="right" />
		<Handle type="target" position="bottom" id="bottom" />
		<Handle type="target" position="left" id="left" />

		<Handle type="source" position="top" id="top" />
		<Handle type="source" position="right" id="right" />
		<Handle type="source" position="bottom" id="bottom" />
		<Handle type="source" position="left" id="left" />
		<div>{{ data.label }}</div>
	</div>
</template>

<script setup>
	import { Handle } from '@vue-flow/core'
	defineProps({
		data: {
			type: Object,
			default: () => ({}),
		},
	})
</script>

<style scoped>
	.single-node {
		border: 1px solid #bbb;
		border-radius: 7px; background-color: #ffffff;width: 100px;height: 40px;display: flex;align-items: center;justify-content: center;padding: 5px;line-height: 15px;text-align: center;
	}
	.selected .single-node {
		border: 1px solid #555;
	}
</style>