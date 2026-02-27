<template>
	<div class="single-node node-G">
		<Handle type="target" position="top" id="top" />
		<Handle type="target" position="left" id="left" />
		<Handle type="target" position="bottom" id="bottom" />
		<Handle type="target" position="right" id="right" />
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
		border-radius: 50px;width: 60px;height: 40px;display: flex;align-items: center;justify-content: center;background-color: #fff;
		/* border-radius: 7px; background-color: #ffffff;width: 100px;height: 40px;display: flex;align-items: center;justify-content: center;padding: 5px;line-height: 15px;text-align: center; */
	}
	.selected .single-node {
		border: 1px solid #555;
	}
	.editMode .single-node{background-color: #edf5f6;}
</style>