<template>
  <div class="group-node-roles node-G" :style="{ height: snappedHeight + 'px' }">
    <div
      v-for="(role, idx) in data.roles"
      :key="idx"
      class="group-node-role"
    >
      <span v-if="role.name">{{ role.name }}</span>
      <span v-else>未指定</span>
    </div>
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
    import { computed } from 'vue'

    const props = defineProps({
    data: {
        type: Object,
        required: true
    }
    })

    // 每個角色固定 30px 高度，外加 6px 間距（最後一個不用算 gap）
    const rawHeight = computed(() => {
        if (!props.data.roles?.length) return 30
        return props.data.roles.length * 30 + (props.data.roles.length - 1) * 6  + 10 + 4
    })

    // 補齊到最近的 20 倍數
    const snappedHeight = computed(() => {
        return Math.ceil(rawHeight.value / 40) * 40
    })
</script>

<style scoped>
.group-node-roles {
    border-radius: 7px; background-color: #f8f8ff;width: 140px;min-height: 80px;display: flex;align-items: center;justify-content: center;/* padding: 5px; */line-height: 13px;text-align: center;flex-wrap: wrap;flex-direction: column;    border: 2px dashed #888;
    padding: 5px;
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    align-content: space-between;
    position: relative;
}
.or .group-node-roles{
  border: 2px dotted #888;
}

.group-node-role {
    width: 100%;
    background: #e0e7ff;
    border-radius: 50px;
    padding: 0 8px;
    height: 30px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #b4b4ff;
}
</style>
