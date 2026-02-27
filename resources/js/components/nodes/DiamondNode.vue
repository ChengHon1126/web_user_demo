<template>
	<div class="diamond-node node-G">
		<!-- 菱形圖形 -->
		<svg width="80" height="80" style="position:absolute;top:0;left:0;">
			<polygon
				points="40,0 80,40 40,80 0,40"
				fill="#fffbe6"
				stroke="#fbbf24"
				stroke-width="1"
			/>
		</svg>
		<div class="diamond-node-label">{{ data.label }}</div>
		<Handle type="target" position="top" id="top" />
		<Handle type="target" position="right" id="right" />
		<Handle type="target" position="bottom" id="bottom" />
		<Handle type="target" position="left" id="left" />
		<Handle type="source" position="top" id="top" />
		<Handle type="source" position="right" id="right" />
		<Handle type="source" position="bottom" id="bottom" />
		<Handle type="source" position="left" id="left" />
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
	.diamond-node{width:80px;height:80px;position:relative;display: flex;align-items: center;justify-content: center;}
	.diamond-node-label{width:100%;text-align:center;font-weight:bold;z-index: 1;padding: 5px;}
	.conditional-node .diamond-node polygon{stroke: #fbbf24;fill: #fffbe6;}
	.decision-node .diamond-node polygon{stroke: rgb(224 108 173 / 60%);fill: rgb(255 230 245 / 35%);}
</style>