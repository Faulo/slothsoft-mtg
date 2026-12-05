<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns="http://www.w3.org/1999/xhtml" xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
                xmlns:smo="http://schema.slothsoft.net/mtg/oracle" xmlns:sfm="http://schema.slothsoft.net/farah/module"
                xmlns:sfd="http://schema.slothsoft.net/farah/dictionary" exclude-result-prefixes="smo sfm sfd">

    <xsl:import href="farah://slothsoft@mtg/xsl/global" />

    <xsl:template match="/">
        <xsl:variable name="cards" select=".//smo:card" />
        <xsl:variable name="title">
            <xsl:call-template name="gallery-label">
                <xsl:with-param name="key" select="/*/sfm:param[@name = 'gallery-title']/@value" />
                <xsl:with-param name="fallback" select="'Card Gallery'" />
            </xsl:call-template>
        </xsl:variable>
        <html>
            <head>
                <title>
                    <xsl:copy-of select="$title" />
                </title>
                <meta name="viewport" content="width=device-width, initial-scale=1" />
            </head>
            <body>
                <xsl:call-template name="sites.head" />
                <main>
                    <h1>
                        <xsl:copy-of select="$title" />
                    </h1>
                    <xsl:choose>
                        <xsl:when test="$cards">
                            <ul class="cardList">
                                <xsl:for-each select="$cards">
                                    <li>
                                        <xsl:call-template name="card">
                                            <xsl:with-param name="card" select="." />
                                            <xsl:with-param name="mode" select="'view'" />
                                            <xsl:with-param name="open" select="true()" />
                                        </xsl:call-template>
                                    </li>
                                </xsl:for-each>
                            </ul>
                        </xsl:when>
                        <xsl:otherwise>
                            <p>
                                <xsl:call-template name="gallery-label">
                                    <xsl:with-param name="key" select="/*/sfm:param[@name = 'gallery-empty']/@value" />
                                    <xsl:with-param name="fallback" select="'No cards to display.'" />
                                </xsl:call-template>
                            </p>
                        </xsl:otherwise>
                    </xsl:choose>
                </main>
            </body>
        </html>
    </xsl:template>

    <xsl:template name="gallery-label">
        <xsl:param name="key" />
        <xsl:param name="fallback" />
        <xsl:choose>
            <xsl:when test="string($key) != ''">
                <sfd:lookup key="{$key}">
                    <xsl:value-of select="$fallback" />
                </sfd:lookup>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="$fallback" />
            </xsl:otherwise>
        </xsl:choose>
    </xsl:template>
</xsl:stylesheet>
