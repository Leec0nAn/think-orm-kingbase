# ThinkORM 4 独立适配包发布

Composer 从本目录的 `packages.json` 读取版本，并从 `dist/` 下载独立适配包。索引和 ZIP 随 PR 一起合入，无需另行创建 Release 或上传附件。

发新版时，在 `packages.json` 增加新版本及对应的 ZIP 下载地址，然后构建：

```bash
bash packaging/thinkorm4-kingbase/build.sh 1.0.5 packaging/thinkorm4-kingbase/dist
```

构建需要 Bash、PHP CLI 和 `zip`，只打包金仓适配源码和许可证。将索引和生成的 ZIP 一起提交，保留旧版本的索引条目和 ZIP。
