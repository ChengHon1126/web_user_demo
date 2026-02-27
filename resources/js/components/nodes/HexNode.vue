<template>
    <div class="hexnode node-G">
        <svg
            width="60"
            height="40"
            viewBox="0 0 60 40"
            style="position:absolute;top:0;left:0;"
        >
        <polygon
            points="10,0 50,0 60,20 50,40 10,40 0,20"
            fill="#f7eae8"
            stroke="#bbb"
            stroke-width="1"
            stroke-linejoin="round"
        />
        </svg>

        <!-- 中間顯示 icon -->
        <div class="hexnode-label">
        <i class="fa-solid fa-robot"></i>
        </div>

        <!-- Vue Flow 的連接點 -->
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
        // Vue Flow 會傳 node data 下來
        defineProps({
        data: Object,
    })
</script>

<style scoped>
    .hexnode{width:60px;height:40px;position:relative;background-color: transparent;}
    .hexnode .hexnode-label{position: absolute;top: 0px;left: 10px;width: calc(100% - 20px);text-align: center;font-weight: bold;height: 100%;display: flex;align-items: center;justify-content: center;}
    .hexnode .hexnode-label>i{font-size: 17px;color: #999;}
    .vue-flow__node-hex.selected polygon{stroke: #555;}
    /* .hexnode {
    position: relative;
    width: 60px;
    height: 40px;
    }
    .hexnode-label {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 16px;
    font-weight: bold;
    text-align: center;
    } */
</style>